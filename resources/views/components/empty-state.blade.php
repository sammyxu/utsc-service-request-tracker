{{--
    An empty list (R3.8): a real H2 and a sentence in place of the table's
    title, summary line and rows, with an optional "actions" slot (New
    Request, Clear Filters).
--}}
@props(['heading'])
<div {{ $attributes->class('empty-state') }}>
    <h2>{{ $heading }}</h2>
    <p>{{ $slot }}</p>
    @isset($actions)
        <div class="empty-state__actions">{{ $actions }}</div>
    @endisset
</div>
