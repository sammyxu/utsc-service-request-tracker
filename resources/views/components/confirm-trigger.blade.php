{{--
    A confirm step's trigger on the detail pages (S4, S6), from its
    App\Support\ConfirmStep: a one-button GET form to the step's confirm page
    (S7), so it works without JavaScript and carries no CSRF token, which would
    only leak into the URL. data-confirm-dialog names the step's dialog, which
    public/js/confirm-dialog.js opens instead when it can. The button is
    described by the hint beside it (id $step->hintId(), placed by
    request-actions) when the step has one.

    $step     App\Support\ConfirmStep
    $variant  primary (default) | secondary
--}}
@props(['step', 'variant' => 'primary'])
<form method="GET" action="{{ $step->pageUrl }}" data-confirm-dialog="{{ $step->dialogId() }}">
    <x-button :variant="$variant" :aria-describedby="$step->hintId()">{{ $step->triggerLabel }}</x-button>
</form>
