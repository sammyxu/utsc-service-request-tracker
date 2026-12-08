@props(['priority', 'label' => null, 'prefix' => true])
@php
    $code = $priority instanceof \BackedEnum ? (string) $priority->value : (string) $priority;
    $text = $label ?? (is_object($priority) && method_exists($priority, 'label') ? (string) $priority->label() : $code);
    $icon = match ($code) {
        'high' => 'exclamation-triangle',
        'medium' => 'minus-circle',
        'low' => 'arrow-down-circle',
        default => 'question-mark-circle',
    };
@endphp
<span {{ $attributes->class('badge') }} data-priority="{{ $code }}"><x-dynamic-component :component="'icon.'.$icon" class="badge__icon" />@if ($prefix)<span class="visually-hidden">{{ __('app.badges.priority') }} </span>@endif<span class="badge__text">{{ $text }}</span></span>{{--
    Priority badge: text plus a decorative icon. :priority is the priority
    enum (its value and label() are used) or a priority code; :label
    overrides the text. components.css maps data-priority to a tone pair
    (Badge Colours in the wireframes README); an unmapped priority shows in
    grey. Pass :prefix="false" inside a table to drop the hidden
    "Priority:" prefix.

    Icons, distinct from every state icon, never an upward chevron:
    high exclamation-triangle | medium minus-circle | low arrow-down-circle
--}}