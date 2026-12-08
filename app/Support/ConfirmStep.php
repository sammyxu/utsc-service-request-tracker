<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\ServiceRequestState;
use App\Lifecycle\TransitionRule;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\Lang;

/**
 * One confirm step (S7): a change into a final state (Close Request, Confirm
 * Resolution), from transition(), or Take Over, from takeOverFor(). The one
 * source of a step's copy, form, fields, ids and routes: its S7 page
 * (service-requests/confirm) and its dialog on the detail page
 * (<x-confirm-dialog>) both render it through <x-confirm-step>, its trigger on
 * the detail page is <x-confirm-trigger>, and the web Form Requests ask it which
 * confirm page a rejected post goes back to.
 *
 * The form ids are those of 04 API Design, Where Messages Appear:
 * "confirm-{state}" with the note field ":action-note" ("confirm-closed" and
 * "close-note") for a change into a final state, and "take-over" with
 * "take-over-note" for Take Over; the note and hint ids follow ElementIds. The
 * copy is S7's, from lang/en/transitions.php
 * (confirm, by the rule's role and action key, each element falling back on its
 * own) and lang/en/actions.php (take_over_step).
 */
final readonly class ConfirmStep
{
    private const string TRANSITION_PREFIX = 'confirm-';

    private const string TAKE_OVER = 'take-over';

    /**
     * The hidden fields the form posts, form_id last.
     *
     * @var array<string, string>
     */
    public array $fields;

    /**
     * The note field's id: the step's action key, then "-note" (ElementIds::note()).
     */
    public string $noteId;

    /**
     * @param  string  $noteStem  the action key the note field's id starts with
     * @param  array<string, string>  $hidden  the hidden fields the form posts before form_id
     */
    private function __construct(
        public string $formId,
        string $noteStem,
        public string $title,
        public string $heading,
        public string $body,
        public string $field,
        public string $hint,
        public string $button,
        public string $action,
        public string $method,
        array $hidden,
        public string $pageUrl,
        public string $detailUrl,
        public string $triggerLabel,
        public ?string $triggerHint,
    ) {
        $this->noteId = ElementIds::note($noteStem);
        $this->fields = [...$hidden, 'form_id' => $formId];
    }

    /**
     * The confirm step for a change into a final state, by the rule this viewer
     * would use: it posts to_state, expected_state (the state it was shown in) and
     * form_id to requests.transitions.store.
     */
    public static function transition(ServiceRequest $serviceRequest, TransitionRule $rule): self
    {
        $replace = ['number' => $serviceRequest->number, 'label' => $rule->label, 'state' => $rule->to->label()];
        $copy = function (string $element) use ($rule, $replace): string {
            $key = 'transitions.confirm.'.$rule->role->value.'.'.$rule->action.'.'.$element;

            if (! Lang::has($key)) {
                $key = 'transitions.confirm.fallback.'.$element.($element === 'hint' ? '.'.$rule->role->value : '');
            }

            return self::text($key, $replace);
        };
        $hintKey = 'transitions.hints.confirm.'.$rule->role->value.'.'.$rule->action;

        return new self(
            formId: self::TRANSITION_PREFIX.$rule->to->value,
            noteStem: $rule->action,
            title: $copy('title'),
            heading: $copy('heading'),
            body: $copy('body'),
            field: $copy('field'),
            hint: $copy('hint'),
            button: $copy('button'),
            action: route('requests.transitions.store', $serviceRequest),
            method: 'POST',
            hidden: ['to_state' => $rule->to->value, 'expected_state' => $serviceRequest->state->value],
            pageUrl: self::transitionPage($serviceRequest, $rule->to),
            detailUrl: route('requests.show', $serviceRequest),
            triggerLabel: $rule->label,
            triggerHint: self::text(Lang::has($hintKey) ? $hintKey : 'transitions.hints.confirm.fallback', ['label' => $rule->label]),
        );
    }

    /**
     * The Take Over step while $actions offers it, that is while another agent
     * holds the request and it is not final, from that agent; null otherwise. The
     * detail page's trigger and dialog and the confirm page all ask here.
     */
    public static function takeOverFor(ServiceRequest $serviceRequest, AvailableActions $actions): ?self
    {
        $holder = $actions->takeOver ? $serviceRequest->assignedAgent : null;

        return $holder === null ? null : self::takeOver($serviceRequest, $holder);
    }

    /**
     * The Take Over step, from the agent who holds the request now: it posts PUT
     * to requests.assignee.update with take_over_from, so a takeover confirmed on
     * a stale page never takes the request from someone new, and form_id.
     */
    private static function takeOver(ServiceRequest $serviceRequest, User $assignedAgent): self
    {
        $replace = ['number' => $serviceRequest->number, 'agent' => $assignedAgent->name];
        $copy = fn (string $element): string => self::text('actions.take_over_step.'.$element, $replace);

        return new self(
            formId: self::TAKE_OVER,
            noteStem: self::TAKE_OVER,
            title: $copy('title'),
            heading: $copy('heading'),
            body: $copy('body'),
            field: $copy('field'),
            hint: $copy('hint'),
            button: $copy('button'),
            action: route('requests.assignee.update', $serviceRequest),
            method: 'PUT',
            hidden: ['take_over_from' => (string) $assignedAgent->id],
            pageUrl: self::takeOverPage($serviceRequest),
            detailUrl: route('requests.show', $serviceRequest),
            triggerLabel: self::text('actions.take_over'),
            triggerHint: null,
        );
    }

    /**
     * Where a rejected POST .../transitions goes back to (Web\StoreTransitionRequest):
     * the confirm page of the final state its form_id names ("confirm-closed"), or
     * null for any other form, whose errors go to the detail page.
     */
    public static function transitionPageFor(ServiceRequest $serviceRequest, mixed $formId): ?string
    {
        $state = is_string($formId) && str_starts_with($formId, self::TRANSITION_PREFIX)
            ? ServiceRequestState::tryFrom(substr($formId, strlen(self::TRANSITION_PREFIX)))
            : null;

        return $state !== null && $state->isFinal() ? self::transitionPage($serviceRequest, $state) : null;
    }

    /**
     * Where a rejected PUT .../assignee goes back to (Web\UpdateAssigneeRequest): the
     * Take Over confirm page when form_id is "take-over", or null for any other form
     * (Assign to Me), whose errors go to the detail page.
     */
    public static function takeOverPageFor(ServiceRequest $serviceRequest, mixed $formId): ?string
    {
        return $formId === self::TAKE_OVER ? self::takeOverPage($serviceRequest) : null;
    }

    /**
     * The id of the step's <dialog> on the detail page, which its trigger's
     * data-confirm-dialog names ("confirm-closed-dialog", "take-over-dialog").
     */
    public function dialogId(): string
    {
        return $this->formId.'-dialog';
    }

    /**
     * The id of the dialog's H2, which names the dialog (aria-labelledby).
     */
    public function headingId(): string
    {
        return $this->dialogId().'-title';
    }

    /**
     * The id of the hint beside the step's trigger ("confirm-closed-hint"), which
     * describes the trigger's button; null when the trigger has no hint (Take Over).
     */
    public function hintId(): ?string
    {
        return $this->triggerHint === null ? null : ElementIds::hint($this->formId);
    }

    /**
     * Where the confirm page's error summary links each field: the note, change (a
     * rejection's key) and every hidden field the form posts go to the note field,
     * so a tampered post never leaves a dead link (04 API Design, Where Messages
     * Appear).
     *
     * @return array<string, string>
     */
    public function anchors(): array
    {
        return array_fill_keys(['note', 'change', ...array_keys($this->fields)], $this->noteId);
    }

    private static function transitionPage(ServiceRequest $serviceRequest, ServiceRequestState $state): string
    {
        return route('requests.transitions.confirm', [$serviceRequest, $state]);
    }

    private static function takeOverPage(ServiceRequest $serviceRequest): string
    {
        return route('requests.assignee.confirm', $serviceRequest);
    }

    /**
     * @param  array<string, string>  $replace
     */
    private static function text(string $key, array $replace = []): string
    {
        $text = __($key, $replace);

        return is_string($text) ? $text : $key;
    }
}
