<?php

declare(strict_types=1);

namespace App\Http\Requests\Web;

use App\Models\ServiceRequest;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * PUT /requests/{serviceRequest}/assignee: Assign to Me from S6, which posts
 * only form_id assign-to-me (DP-08), and Take Over from its S7 confirm step
 * (form_id take-over), which posts take_over_from and an optional note. The rules and messages are
 * the ones 04 API Design gives for Assignment, shared with the API. The
 * assignment outcomes themselves are AssignServiceRequest's.
 */
final class UpdateAssigneeRequest extends FormRequest
{
    /**
     * Only agents assign. Gate::inspect() keeps the policy's message for the 403
     * page ("Only agents can assign requests.").
     */
    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect('assign', $this->serviceRequest());
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'take_over_from' => ['nullable', 'integer'],
            'note' => ['nullable', 'string', 'max:2000', 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'take_over_from.integer' => 'Enter the ID of the agent you are taking over from.',
            'note.string' => 'Note must be text.',
            'note.max' => 'Note must be 2,000 characters or fewer.',
            'note.not_regex' => 'Remove unsupported characters from the note.',
        ];
    }

    public function takeOverFrom(): ?int
    {
        $takeOverFrom = $this->validated('take_over_from');

        return is_numeric($takeOverFrom) ? (int) $takeOverFrom : null;
    }

    public function note(): ?string
    {
        $note = $this->validated('note');

        return is_string($note) ? $note : null;
    }

    /**
     * Validation errors from the Take Over confirm step (form_id "take-over") go back
     * to that step; any other form's go back to the detail page.
     */
    protected function getRedirectUrl(): string
    {
        $serviceRequest = $this->serviceRequest();

        return $this->input('form_id') === 'take-over'
            ? route('requests.assignee.confirm', $serviceRequest)
            : route('requests.show', $serviceRequest);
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
