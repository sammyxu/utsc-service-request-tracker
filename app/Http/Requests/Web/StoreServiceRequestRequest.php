<?php

declare(strict_types=1);

namespace App\Http\Requests\Web;

use App\Enums\Category;
use App\Enums\Priority;
use App\Models\ServiceRequest;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * POST /requests (S3). The rules and messages are the ones 04 API Design gives
 * for Submit a Request, shared with POST /api/v1/requests. TrimStrings and
 * ConvertEmptyStringsToNull have already run, so whitespace-only text counts as
 * missing. There is no bail: a title sent as an array fails string, min and
 * not_regex together, and the error summary shows the first, "Title must be text."
 */
final class StoreServiceRequestRequest extends FormRequest
{
    /**
     * A rejected submission goes back to New Request with the errors and the input (PRG).
     *
     * @var string
     */
    protected $redirectRoute = 'requests.create';

    /**
     * Only requesters submit. Gate::inspect() keeps the policy's message for the
     * 403 page ("Only requesters can submit requests."), where can() would not.
     */
    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect('create', ServiceRequest::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:5', 'max:120', 'not_regex:/[\x00-\x1F\x7F]/u'],
            'description' => ['required', 'string', 'min:10', 'max:5000', 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u'],
            'category' => ['required', Rule::enum(Category::class)],
            'priority' => ['required', Rule::enum(Priority::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Enter a title.',
            'title.string' => 'Title must be text.',
            'title.min' => 'Title must be at least 5 characters.',
            'title.max' => 'Title must be 120 characters or fewer.',
            'title.not_regex' => 'Remove unsupported characters from the title.',
            'description.required' => 'Enter a description.',
            'description.string' => 'Description must be text.',
            'description.min' => 'Description must be at least 10 characters.',
            'description.max' => 'Description must be 5,000 characters or fewer.',
            'description.not_regex' => 'Remove unsupported characters from the description.',
            'category.required' => 'Select a category.',
            'category.enum' => 'Select a valid category: '.implode(' | ', array_column(Category::cases(), 'value')).'.',
            'priority.required' => 'Select a priority.',
            'priority.enum' => 'Select a valid priority: '.implode(' | ', array_column(Priority::cases(), 'value')).'.',
        ];
    }

    public function title(): string
    {
        return (string) $this->validated('title');
    }

    public function description(): string
    {
        return (string) $this->validated('description');
    }

    public function category(): Category
    {
        return Category::from((string) $this->validated('category'));
    }

    public function priority(): Priority
    {
        return Priority::from((string) $this->validated('priority'));
    }

    /**
     * Line breaks are stored as LF, so a description typed on Windows is the same
     * text and the same length.
     */
    protected function prepareForValidation(): void
    {
        $description = $this->input('description');

        if (is_string($description)) {
            $this->merge(['description' => str_replace("\r\n", "\n", $description)]);
        }
    }
}
