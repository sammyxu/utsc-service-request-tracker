<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Actions\SubmitServiceRequest;
use App\Enums\HistoryEvent;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\ResolvesSignedInUser;
use App\Http\Requests\Web\StoreServiceRequestRequest;
use App\Models\HistoryEntry;
use App\Models\ServiceRequest;
use App\Queries\ListHistoryEntries;
use App\Queries\ListServiceRequests;
use App\Queries\ServiceRequestFilters;
use App\Support\AvailableActions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The request pages: the list (S2 My Requests for requesters, S5 Request Queue
 * for agents), New Request (S3) and the detail page (S4 and S6). Thin: the
 * queries read, SubmitServiceRequest writes, and the policy and the lifecycle
 * decide what each viewer may do.
 */
final class ServiceRequestController extends Controller
{
    use ResolvesSignedInUser;

    /**
     * The session key holding the list URL last shown (with its filters and page),
     * so the detail page's back link returns to it.
     */
    public const LIST_URL_SESSION_KEY = 'requests_list_url';

    /**
     * GET /requests: every user's home after Sign In. Agents get the State and
     * Assigned To filters, read leniently (an invalid value is ignored, never
     * reported); My Requests has no filter form, so requesters get the page only.
     */
    public function index(Request $request, ListServiceRequests $list): View
    {
        $user = $this->signedInUser($request);

        // Only these are read on the web: the page size stays at S5's 15, whatever
        // per_page says.
        $filters = ServiceRequestFilters::lenient(Arr::only(
            $request->query(),
            $user->role === Role::Agent ? ['state', 'assigned', 'page'] : ['page'],
        ));

        // The list as read (ServiceRequestFilters::query(), which the pagination links
        // also carry): the applied filters in the filter form's order, never a value
        // the list ignored, then the page from page 2 on. fullUrl() would sort the
        // keys. Page 1 is written as Apply Filters writes it, with no page, though the
        // paginator's own link back to page 1 says page=1.
        $request->session()->put(self::LIST_URL_SESSION_KEY, route('requests.index', [
            ...$filters->query(),
            ...($filters->page > 1 ? ['page' => $filters->page] : []),
        ]));

        return view('service-requests.index', [
            'user' => $user,
            'requests' => $list->handle($user, $filters),
            'filters' => $filters,
        ]);
    }

    /**
     * GET /requests/new, behind can:create (agents get the 403 page with the policy's message).
     */
    public function create(Request $request): View
    {
        return view('service-requests.create', ['user' => $this->signedInUser($request)]);
    }

    /**
     * POST /requests: a valid submission opens the new request with its success
     * message; a rejected one goes back to New Request (StoreServiceRequestRequest).
     */
    public function store(StoreServiceRequestRequest $request, SubmitServiceRequest $submit): RedirectResponse
    {
        $serviceRequest = $submit->handle(
            $this->signedInUser($request),
            $request->title(),
            $request->description(),
            $request->category(),
            $request->priority(),
        );

        return redirect()->route('requests.show', $serviceRequest)
            ->with('success', __('requests.submitted', ['number' => $serviceRequest->number]));
    }

    /**
     * GET /requests/{serviceRequest}: the binding has already answered 404 for a
     * request this user cannot see.
     */
    public function show(Request $request, ServiceRequest $serviceRequest, ListHistoryEntries $history): View
    {
        $user = $this->signedInUser($request);

        Gate::forUser($user)->authorize('view', $serviceRequest);

        $entries = $history->handle($serviceRequest);

        return view('service-requests.show', [
            'user' => $user,
            'serviceRequest' => $serviceRequest,
            'history' => $entries,
            'latestNote' => self::latestNote($entries),
            'actions' => AvailableActions::for($user, $serviceRequest),
            'backUrl' => self::backUrl($request),
        ]);
    }

    /**
     * The entry that set the current state (the submission, or the latest state
     * change), when it has a note: the Latest Note block (S4, S6).
     *
     * @param  Collection<int, HistoryEntry>  $entries
     */
    private static function latestNote(Collection $entries): ?HistoryEntry
    {
        $entry = $entries->last(
            fn (HistoryEntry $entry): bool => $entry->event === HistoryEvent::Created || $entry->event === HistoryEvent::StateChanged,
        );

        return $entry !== null && is_string($entry->note) && trim($entry->note) !== '' ? $entry : null;
    }

    /**
     * The list URL last shown in this session, so "Back to Request Queue" keeps the
     * filters and page; /requests when there is none.
     */
    private static function backUrl(Request $request): string
    {
        $index = route('requests.index');
        $url = $request->session()->get(self::LIST_URL_SESSION_KEY);

        return is_string($url) && ($url === $index || str_starts_with($url, $index.'?')) ? $url : $index;
    }
}
