@props(['state', 'label' => null, 'prefix' => true])
@php
    $code = $state instanceof \BackedEnum ? (string) $state->value : (string) $state;
    $text = $label ?? (is_object($state) && method_exists($state, 'label') ? (string) $state->label() : $code);
    $icon = match ($code) {
        'new' => 'sparkles',
        'in_progress' => 'play-circle',
        'on_hold' => 'pause-circle',
        'resolved' => 'check-circle',
        'closed' => 'lock-closed',
        default => 'question-mark-circle',
    };
@endphp
<span {{ $attributes->class('badge') }} data-state="{{ $code }}"><x-dynamic-component :component="'icon.'.$icon" class="badge__icon" />@if ($prefix)<span class="visually-hidden">{{ __('app.badges.state') }} </span>@endif<span class="badge__text">{{ $text }}</span></span>{{--
    State badge: text plus a decorative icon. :state is the state enum (its
    value and label() are used) or a state code; :label overrides the text.
    components.css maps data-state to a tone pair (Badge Colours in the
    wireframes README), and an unmapped state shows in grey with the
    question-mark icon. Inside a table the column header gives the context,
    so pass :prefix="false" there to drop the hidden "State:" prefix.

    Icons, one distinct shape per state and priority, never an upward chevron:
    new sparkles | in_progress play-circle | on_hold pause-circle |
    resolved check-circle | closed lock-closed | unmapped question-mark-circle
--}}