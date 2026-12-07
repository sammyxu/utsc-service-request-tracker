{{--
    History (S4, S6): the count line ("1 entry, oldest first" or ":count
    entries, oldest first") and an ordered list, oldest first. Fill it with
    <x-history.item>; the page supplies the H2 "History".
--}}
@props(['count'])
<p class="history__count">{{ trans_choice(':count entry, oldest first|:count entries, oldest first', (int) $count, ['count' => (int) $count]) }}</p>
<ol {{ $attributes->class('history') }}>
    {{ $slot }}
</ol>
