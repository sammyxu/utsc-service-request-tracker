<?php

declare(strict_types=1);

namespace App\Http\Requests\Web;

use App\Enums\ServiceRequestState;
use App\Http\Requests\StoreTransitionRequest as SharedStoreTransitionRequest;
use App\Models\ServiceRequest;

/**
 * POST /requests/{serviceRequest}/transitions, from the S6 shared form
 * (form_id change), the S4 per-rule forms (form_id = the rule's action key, such
 * as reopen) and the S7 confirm steps (confirm-closed). The rules, messages,
 * policy check and line-break handling are the shared ones the API uses (04 API
 * Design, Change State). The web adds only where a rejected form goes back to.
 */
final class StoreTransitionRequest extends SharedStoreTransitionRequest
{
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
