<?php

declare(strict_types=1);

namespace App\Http\Requests\Web;

use App\Http\Requests\UpdateAssigneeRequest as SharedUpdateAssigneeRequest;
use App\Models\ServiceRequest;
use App\Support\ConfirmStep;

/**
 * PUT /requests/{serviceRequest}/assignee: Assign to Me from S6, which posts
 * only form_id assign-to-me (DP-08), and Take Over from its S7 confirm step
 * (form_id take-over), which posts take_over_from and an optional note. The
 * rules, messages, policy check and line-break handling are the shared ones the
 * API uses (04 API Design, Assignment). The web adds only where a rejected form
 * goes back to.
 */
final class UpdateAssigneeRequest extends SharedUpdateAssigneeRequest
{
    /**
     * Validation errors from the Take Over confirm step (form_id "take-over") go back
     * to that step, as App\Support\ConfirmStep, the one source of its form_id, says;
     * any other form's go back to the detail page.
     */
    protected function getRedirectUrl(): string
    {
        $serviceRequest = $this->serviceRequest();

        return ConfirmStep::takeOverPageFor($serviceRequest, $this->input('form_id'))
            ?? route('requests.show', $serviceRequest);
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
