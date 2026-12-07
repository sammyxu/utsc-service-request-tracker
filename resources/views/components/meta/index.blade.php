@props(['items' => []])
@php
    $pieces = [];

    foreach ($items as $item) {
        if (is_scalar($item) || $item instanceof \Stringable) {
            $text = trim((string) $item);

            if ($text !== '') {
                $pieces[] = $text;
            }
        }
    }

    if ($slot->hasActualContent()) {
        $pieces[] = $slot;
    }
@endphp
<span {{ $attributes->class('meta') }}>@foreach ($pieces as $piece)@if (! $loop->first)<x-meta.sep />@endif<span>{{ $piece }}</span>@endforeach</span>{{--
    Inline items separated by " | " (wireframes README, Layout and Navigation).
    Each string in :items is escaped and wrapped in a <span>; empty items are
    skipped. Anything in the slot (a <time> element, for example) becomes the
    last item. For other mixed content, put <x-meta.sep /> between your own
    spans.
--}}