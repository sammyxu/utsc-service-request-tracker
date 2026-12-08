<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Exceptions\DomainRuleException;
use App\Models\ServiceRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The web side of a domain rejection (05 Security and Privacy Design, Error
 * Handling): a change the lifecycle or the assignment rules refused goes back
 * to the request's detail page, in its current state, with the message in the
 * error summary and the typed input kept. The message sits on the exception's
 * field (note, for a missing required note, shown in the form named by
 * form_id) or on "change", which the summary links to #request-status. JSON
 * callers get null, so the API's own rendering applies. The domain.rejected
 * log line is written once, for the web and the API, in bootstrap/app.php.
 */
final class DomainRejectionRedirect
{
    public static function render(DomainRuleException $exception, Request $request): ?RedirectResponse
    {
        if (ApiErrorResponse::wanted($request)) {
            return null;
        }

        $serviceRequest = $request->route('serviceRequest');

        if (! $serviceRequest instanceof ServiceRequest) {
            return null;
        }

        return redirect()->route('requests.show', $serviceRequest)
            ->withErrors([$exception->field() ?? 'change' => $exception->getMessage()])
            ->withInput();
    }
}
