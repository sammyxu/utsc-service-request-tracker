@props(['variant' => 'primary', 'href' => null, 'type' => 'submit', 'context' => null])
@php
    $variant = in_array($variant, ['primary', 'secondary', 'danger'], true) ? $variant : 'primary';
    $type = in_array($type, ['submit', 'button', 'reset'], true) ? $type : 'submit';
    $classes = ['button', 'button--'.$variant];
@endphp
@if (is_string($href) && $href !== '')
<a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}@if (filled($context))<span class="visually-hidden"> ({{ $context }})</span>@endif</a>
@else
<button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}@if (filled($context))<span class="visually-hidden"> ({{ $context }})</span>@endif</button>
@endif{{--
    One shape for every button. variant: primary (default) | secondary |
    danger (only the final "Yes" of a confirm step). With :href it renders a
    link styled as a button, for actions that navigate (New Request).
    :context adds trailing visually hidden text in parentheses, so the
    accessible name starts with the visible label: "Assign to Me (SR-0020)".
    Other attributes (name, value, form, data-*) pass through.
--}}