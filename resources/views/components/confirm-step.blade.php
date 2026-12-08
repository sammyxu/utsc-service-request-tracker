{{--
    One confirm step (S7) from its App\Support\ConfirmStep, the one template for
    both its page and its dialog: the heading, the body saying what the change
    does, then the form with <x-csrf /> (and @method when the step's method is
    not POST), the step's hidden fields (to_state and expected_state, or
    take_over_from, then form_id), the optional note field, the danger "Yes"
    button and Go Back. Every confirm-step note is optional, and its label says
    "(Optional)".

    The page (service-requests/confirm): an H1, and nothing autofocused, so the
    heading and body are read first; Go Back is a link to the detail page; the
    note keeps the typed text and shows its error when the form came back with
    one (form_id).

    :dialog true (<x-confirm-dialog>): an H2 that names the dialog and takes
    initial focus (tabindex="-1" plus autofocus); Go Back is a
    formmethod="dialog" button, which closes the dialog as Esc does; the note
    starts empty and without an error, as the page does when it opens, because
    a refused change shows its typed note on the detail page (S7 States).

    $step    App\Support\ConfirmStep
    $dialog  bool, default false
--}}
@props(['step', 'dialog' => false])
@php
    $dialog = $dialog === true;
@endphp
<div {{ $attributes->class('confirm-step') }}>
    @if ($dialog)
        <h2 class="dialog__title" id="{{ $step->headingId() }}" tabindex="-1" autofocus>{{ $step->heading }}</h2>
    @else
        <h1>{{ $step->heading }}</h1>
    @endif
    <div class="confirm-step__body"><p>{{ $step->body }}</p></div>
    <form class="confirm-step__form" method="POST" action="{{ $step->action }}" novalidate>
        <x-csrf />
        @if ($step->method !== 'POST')
            @method($step->method)
        @endif
        @foreach ($step->fields as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
        <x-field.textarea name="note" :id="$step->noteId" :form-id="$step->formId" :label="$step->field" :hint="$step->hint" :value="$dialog ? '' : null" :error="$dialog ? '' : null" />
        <div class="button-group">
            <x-button variant="danger">{{ $step->button }}</x-button>
            @if ($dialog)
                <x-button variant="secondary" formmethod="dialog">{{ __('requests.detail.go_back') }}</x-button>
            @else
                <a class="button-group__link" href="{{ $step->detailUrl }}">{{ __('requests.detail.go_back') }}</a>
            @endif
        </div>
    </form>
</div>
