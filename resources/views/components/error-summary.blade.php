{{--
    "There Is a Problem": first in <main>, focused on load (tabindex="-1" plus
    autofocus) and role="alert". One link per field with an error, in field
    order: :order lists field names first (others follow in the bag's order),
    and :anchors maps a field to the id its link targets, so radio groups
    link to their first option and rejected changes to the status block:
    ['category' => 'category-hardware', 'change' => 'request-status'].
    Anything else links to "#{field}". :errors is a ViewErrorBag or a
    MessageBag; the first message of each field is shown.
--}}
@props(['errors', 'anchors' => [], 'order' => []])
@php
    $bag = $errors instanceof \Illuminate\Support\ViewErrorBag ? $errors->getBag('default') : $errors;
    $keys = array_keys($bag->messages());
    $ordered = array_values(array_unique(array_merge(array_values(array_intersect($order, $keys)), $keys)));
    $links = [];

    foreach ($ordered as $key) {
        $message = $bag->first($key);
        $field = \Illuminate\Support\Str::before((string) $key, '.');

        if (is_string($message) && $message !== '') {
            $links[] = ['href' => '#'.($anchors[$key] ?? $anchors[$field] ?? $field), 'message' => $message];
        }
    }
@endphp
@if ($links !== [])
<div {{ $attributes->class('error-summary') }} role="alert" tabindex="-1" autofocus aria-labelledby="error-summary-title">
    <h2 class="error-summary__title" id="error-summary-title">{{ __('app.messages.error_summary') }}</h2>
    <ul class="error-summary__list">
        @foreach ($links as $link)
            <li><a href="{{ $link['href'] }}">{{ $link['message'] }}</a></li>
        @endforeach
    </ul>
</div>
@endif
