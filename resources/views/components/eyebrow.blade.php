@props(['items' => []])
<p {{ $attributes->class('eyebrow') }}>@if ($items !== [])<x-meta :items="$items" />@else{{ $slot }}@endif</p>{{--
    The line above an H1: a <p>, never a heading. Give :items for
    " | "-separated parts (":number | :category | :priority Priority"), or a
    slot for a single phrase ("Error 403").
--}}