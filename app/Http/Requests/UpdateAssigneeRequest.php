<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesLineBreaks;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Assign to Me, or Take Over with take_over_from, from the detail page and PUT
 * /api/v1/requests/{id}/assignee. Rules and messages are 04 API Design,
 * Assignment. The assigned agent is always the caller: there is no field to
 * name another agent, and an agent_id field is ignored. The outcomes are
 * AssignServiceRequest's.
 *
 * The one source of these rules: the web's Web\UpdateAssigneeRequest extends
 * this class and adds only where a rejected form goes back to.
 */
class UpdateAssigneeRequest extends FormRequest
{
    use NormalizesLineBreaks;

    /**
     * Only agents assign. Gate::inspect() keeps the policy's message.
     */
    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect('assign', $this->route('serviceRequest'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // numeric before integer: the integer rule alone reads a JSON true as 1, a real id.
            'take_over_from' => ['bail', 'nullable', 'numeric', 'integer'],
            'note' => ['bail', 'nullable', 'string', 'max:2000', 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'take_over_from.numeric' => 'Enter the ID of the agent you are taking over from.',
            'take_over_from.integer' => 'Enter the ID of the agent you are taking over from.',

            'note.string' => 'Note must be text.',
            'note.max' => 'Note must be 2,000 characters or fewer.',
            'note.not_regex' => 'Remove unsupported characters from the note.',
        ];
    }

    /**
     * The agent the caller is taking the request over from, or null for Assign to Me.
     */
    public function takeOverFrom(): ?int
    {
        $agentId = $this->validated('take_over_from');

        if ($agentId === null) {
            return null;
        }

        // The same reading as the integer rule that accepted it.
        $agentId = filter_var($agentId, FILTER_VALIDATE_INT);

        return $agentId === false ? null : $agentId;
    }

    public function note(): ?string
    {
        $note = $this->validated('note');

        return is_string($note) ? $note : null;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeLineBreaks('note');
    }
}
