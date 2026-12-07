{{--
    A confirm step (S7) as a page: the H1, the body slot saying what the
    change does, then a form with <x-csrf /> (and @method when :method is not
    POST), the default slot (hidden to_state and expected_state or
    take_over_from, form_id, and the optional note field), the danger
    "Yes" button and the "Go Back" link to :back-href. Nothing is
    autofocused, so the heading and body are read first. Every confirm-step
    note is optional, and its label says "(Optional)".
--}}
@props(['heading', 'action', 'confirmLabel', 'backHref', 'method' => 'POST'])
@php
    $method = strtoupper((string) $method);
@endphp
<div {{ $attributes->class('confirm-step') }}>
    <h1>{{ $heading }}</h1>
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
            <a class="button-group__link" href="{{ $backHref }}">{{ __('requests.detail.go_back') }}</a>
        </div>
    </form>
</div>
