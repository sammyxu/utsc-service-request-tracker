<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Exceptions\DomainRuleException;
use App\Models\ServiceRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * The web side of a domain rejection (05 Security and Privacy Design, Error
 * Handling): a change the lifecycle or the assignment rules refused goes back
 * to the request's detail page, in its current state, with the message in the
 * error summary and the typed input kept. The message sits on the exception's
 * field (note, for a missing required note, shown in the form named by
 * form_id) or on "change", which the summary links to #request-status. JSON
 * callers get null, so the API's own rendering applies.
 */
final class DomainRejectionRedirect
{
    public static function render(DomainRuleException $exception, Request $request): ?RedirectResponse
    {
        if ($request->is('api', 'api/*') || $request->expectsJson()) {
            return null;
        }

        $serviceRequest = $request->route('serviceRequest');

        if (! $serviceRequest instanceof ServiceRequest) {
            return null;
        }

        // Ids and codes only: never the note (SD-21). The log context carries the correlation ID.
        Log::info('domain.rejected', [
            'code' => $exception->errorCode()->value,
            'user_id' => $request->user()?->getAuthIdentifier(),
            'service_request_id' => $serviceRequest->id,
        ]);

        return redirect()->route('requests.show', $serviceRequest)
            ->withErrors([$exception->field() ?? 'change' => $exception->getMessage()])
            ->withInput();
    }
}
