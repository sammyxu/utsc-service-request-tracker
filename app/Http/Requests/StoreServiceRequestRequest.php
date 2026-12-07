<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\Category;
use App\Enums\Priority;
use App\Http\Requests\Concerns\NormalizesLineBreaks;
use App\Models\ServiceRequest;
use App\Support\EnumCodes;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Submit a request, from the New Request form and POST /api/v1/requests. Rules
 * and messages are 04 API Design, Submit a Request. Only these four fields are
 * read; the requester, state, assigned agent and dates are the server's.
 *
 * Each text rule list bails at its first failure (DP-03), so a title sent as an
 * array reads "Title must be text." and nothing more.
 *
 * The one source of these rules: the web's Web\StoreServiceRequestRequest
 * extends this class and adds only where a rejected form goes back to.
 */
class StoreServiceRequestRequest extends FormRequest
{
    use NormalizesLineBreaks;

    /**
     * Only requesters submit. Gate::inspect() keeps the policy's message.
     */
    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect('create', ServiceRequest::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['bail', 'required', 'string', 'min:5', 'max:120', 'not_regex:/[\x00-\x1F\x7F]/u'],
            'description' => ['bail', 'required', 'string', 'min:10', 'max:5000', 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u'],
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
            'category.enum' => 'Select a valid category: '.EnumCodes::of(Category::class).'.',

            'priority.required' => 'Select a priority.',
            'priority.enum' => 'Select a valid priority: '.EnumCodes::of(Priority::class).'.',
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

    protected function prepareForValidation(): void
    {
        $this->normalizeLineBreaks('description');
    }
}
