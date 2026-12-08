<?php

declare(strict_types=1);

namespace App\Queries;

use App\Enums\AssignedFilter;
use App\Enums\ServiceRequestState;
use App\Exceptions\InvalidQueryParameterException;
use App\Support\EnumCodes;

/**
 * The list filters, read from the query string: state, assigned, page and
 * per_page (04 API Design, Filters, Sorting and Pagination). Only these four are
 * read; any other parameter, such as requester_id, is ignored, so filters can
 * only narrow what the caller may see.
 *
 * A value must be a single string: is_string() runs before tryFrom(), so
 * state[]=new is an invalid value, never a 500. An empty value counts as absent.
 * The API answers invalid values with 400 (strict()); the web Request Queue
 * ignores them (lenient()).
 */
final readonly class ServiceRequestFilters
{
    public const DEFAULT_PER_PAGE = 15;

    public const MAX_PER_PAGE = 100;

    /**
     * @param  array<string, list<string>>  $errors  the invalid parameters' messages, in parameter order
     * @param  bool  $perPageRead  whether a valid per_page was read (only the API reads it), so the links keep it
     */
    private function __construct(
        public ?ServiceRequestState $state,
        public ?AssignedFilter $assigned,
        public int $page,
        public int $perPage,
        public array $errors,
        private bool $perPageRead,
    ) {}

    /**
     * For the API: any invalid value is a 400 listing every invalid parameter.
     *
     * @param  array<array-key, mixed>  $query
     *
     * @throws InvalidQueryParameterException
     */
    public static function strict(array $query): self
    {
        $filters = self::parse($query);

        if ($filters->errors !== []) {
            throw new InvalidQueryParameterException($filters->errors);
        }

        return $filters;
    }

    /**
     * For the web: an invalid value is ignored, as if it had not been sent.
     *
     * @param  array<array-key, mixed>  $query
     */
    public static function lenient(array $query): self
    {
        return self::parse($query);
    }

    /**
     * The applied filters as codes, as the API echoes them in meta.filters.
     *
     * @return array{state: string|null, assigned: string|null}
     */
    public function toArray(): array
    {
        return ['state' => $this->state?->value, 'assigned' => $this->assigned?->value];
    }

    /**
     * Whether any filter is applied (the page and page size do not count).
     */
    public function isFiltered(): bool
    {
        return $this->state !== null || $this->assigned !== null;
    }

    /**
     * The list as read, as query parameters, for every link that keeps it: the
     * applied filters in the filter form's order (state, then assigned), then
     * per_page when a valid one was read (only the API reads it). A value the list
     * ignored is never here: an invalid or empty value, a parameter the caller's
     * list does not read (a requester's state on the web, per_page on the web) and
     * any other parameter, such as requester_id. The one source of those links:
     * the pagination links of the web and the API (ListServiceRequests) and the
     * web's back link (Web\ServiceRequestController), each adding the page last.
     *
     * @return array<string, string>
     */
    public function query(): array
    {
        return [
            ...array_filter($this->toArray(), fn (?string $value): bool => $value !== null),
            ...($this->perPageRead ? ['per_page' => (string) $this->perPage] : []),
        ];
    }

    /**
     * @param  array<array-key, mixed>  $query
     */
    private static function parse(array $query): self
    {
        $errors = [];

        $state = self::present($query, 'state');
        $stateFilter = null;

        if ($state !== null) {
            $stateFilter = is_string($state) ? ServiceRequestState::tryFrom($state) : null;

            if ($stateFilter === null) {
                $errors['state'] = [__('errors.api.query.state', ['codes' => EnumCodes::of(ServiceRequestState::class)])];
            }
        }

        $assigned = self::present($query, 'assigned');
        $assignedFilter = null;

        if ($assigned !== null) {
            $assignedFilter = is_string($assigned) ? AssignedFilter::tryFrom($assigned) : null;

            if ($assignedFilter === null) {
                $errors['assigned'] = [__('errors.api.query.assigned', ['codes' => EnumCodes::of(AssignedFilter::class)])];
            }
        }

        $page = self::pageNumber(self::present($query, 'page'));

        if ($page === false) {
            $errors['page'] = [__('errors.api.query.page')];
        }

        $perPage = self::wholeNumber(self::present($query, 'per_page'), self::MAX_PER_PAGE);

        if ($perPage === false) {
            $errors['per_page'] = [__('errors.api.query.per_page', ['max' => self::MAX_PER_PAGE])];
        }

        return new self(
            $stateFilter,
            $assignedFilter,
            is_int($page) ? $page : 1,
            is_int($perPage) ? $perPage : self::DEFAULT_PER_PAGE,
            $errors,
            is_int($perPage),
        );
    }

    /**
     * The parameter's value, or null when it is missing or empty.
     *
     * @param  array<array-key, mixed>  $query
     */
    private static function present(array $query, string $name): mixed
    {
        $value = $query[$name] ?? null;

        return $value === '' ? null : $value;
    }

    /**
     * A page of 1 or more written in digits only; null when absent and false when
     * invalid. Any page from intdiv(PHP_INT_MAX, MAX_PER_PAGE) up, even one too
     * large for an integer, is read as that page. It is still past the end of any
     * list, so it gets data: [] (04 API Design, Filters, Sorting and Pagination),
     * and its offset, (page - 1) * per_page, stays an integer instead of
     * overflowing to 0 and returning page 1's requests.
     */
    private static function pageNumber(mixed $value): int|false|null
    {
        $highest = intdiv(PHP_INT_MAX, self::MAX_PER_PAGE);
        $page = self::wholeNumber($value, PHP_INT_MAX);

        if (is_int($page)) {
            return min($page, $highest);
        }

        // Digits without a leading zero fail only by overflowing an integer.
        if ($page === false && is_string($value) && preg_match('/^[1-9][0-9]*$/', $value) === 1) {
            return $highest;
        }

        return $page;
    }

    /**
     * A whole number from 1 to $max written in digits only; null when absent and
     * false when invalid.
     */
    private static function wholeNumber(mixed $value, int $max): int|false|null
    {
        if ($value === null) {
            return null;
        }

        if (! is_string($value) || preg_match('/^[0-9]+$/', $value) !== 1) {
            return false;
        }

        return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $max]]);
    }
}
