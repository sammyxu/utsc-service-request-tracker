{{--
    A confirm step (S7) as a page: the H1, the body slot saying what the
    change does, then a form with <x-csrf /> (and @method when :method is not
    POST), the default slot (hidden to_state and expected_state or
    take_over_from, form_id, and the optional note field), the danger
    "Yes" button and the "Go Back" link to :back-href. Nothing is
    autofocused, so the heading and body are read first. Every confirm-step
    note is optional, and its label says "(Optional)".

    With :dialog, the id of the <dialog> that holds it (<x-confirm-dialog>),
    the same step as that dialog's content: the heading is an H2 that names
    the dialog (id ":dialog-title") and takes initial focus (tabindex="-1"
    plus autofocus), and "Go Back" is a formmethod="dialog" button, which
    closes the dialog as Esc does. The form and its fields are the page's.
--}}
@props(['heading', 'action', 'confirmLabel', 'backHref' => null, 'method' => 'POST', 'dialog' => null])
@php
    $method = strtoupper((string) $method);
    $dialog = is_string($dialog) && $dialog !== '' ? $dialog : null;
@endphp
<div {{ $attributes->class('confirm-step') }}>
    @if ($dialog === null)
        <h1>{{ $heading }}</h1>
    @else
        <h2 class="dialog__title" id="{{ $dialog }}-title" tabindex="-1" autofocus>{{ $heading }}</h2>
    @endif
    @isset($body)
        <div class="confirm-step__body">{{ $body }}</div>
    @endisset
    <form class="confirm-step__form" method="POST" action="{{ $action }}" novalidate>
        <x-csrf />
        @if ($method !== 'POST')
            @method($method)
        @endif
        {{ $slot }}
        <div class="button-group">
            <x-button variant="danger">{{ $confirmLabel }}</x-button>
            @if ($dialog === null)
                <a class="button-group__link" href="{{ $backHref }}">{{ __('requests.detail.go_back') }}</a>
            @else
                <x-button variant="secondary" formmethod="dialog">{{ __('requests.detail.go_back') }}</x-button>
            @endif
        </div>
    </form>
</div>
