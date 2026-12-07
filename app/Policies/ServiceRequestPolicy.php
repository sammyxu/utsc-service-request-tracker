<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Lifecycle\Lifecycle;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * What each role may do at all. It never decides a single state change: whether
 * this user may make this change now is the lifecycle's decision, checked in
 * TransitionServiceRequest. Every method returns a Response, so a denial keeps
 * its message (Form Requests call Gate::inspect(), never can()).
 */
final class ServiceRequestPolicy
{
    public function viewAny(User $user): Response
    {
        return Response::allow();
    }

    /**
     * Agents see every request; requesters see their own. The route binding already
     * answers 404 for a request the user cannot see (SD-07), so this repeats the rule
     * for any caller that skips the binding.
     */
    public function view(User $user, ServiceRequest $serviceRequest): Response
    {
        if ($user->role === Role::Agent || $serviceRequest->requester_id === $user->id) {
            return Response::allow();
        }

        return Response::deny(__('errors.forbidden'));
    }

    public function create(User $user): Response
    {
        if ($user->role === Role::Requester) {
            return Response::allow();
        }

        return Response::deny(__('errors.only_requesters_submit'));
    }

    public function assign(User $user, ServiceRequest $serviceRequest): Response
    {
        if ($user->role === Role::Agent) {
            return Response::allow();
        }

        return Response::deny(__('errors.only_agents_assign'));
    }

    /**
     * Agents may ask for state changes, and so may the owning requester while the
     * lifecycle has any requester rule (it has two: Confirm Resolution and Reopen Request).
     */
    public function transition(User $user, ServiceRequest $serviceRequest): Response
    {
        if ($user->role === Role::Agent) {
            return Response::allow();
        }

        if ($serviceRequest->requester_id === $user->id && self::lifecycleHasRequesterRules()) {
            return Response::allow();
        }

        return Response::deny(__('errors.only_agents_transition'));
    }

    private static function lifecycleHasRequesterRules(): bool
    {
        foreach (Lifecycle::rules() as $rule) {
            if ($rule->role === Role::Requester) {
                return true;
            }
        }

        return false;
    }
}
