{{--
    A data table (S2, S5). The visible title and the optional summary line
    sit above a focusable sideways-scrolling region (role="region",
    tabindex="0", labelled by the caption). The table keeps a real <caption>
    with the same title for screen readers (the visible title is
    aria-hidden, so it is read once), and is described by the summary line.
    :columns are the Title Case headers (<th scope="col">); :sorted-by names
    the column the rows are sorted by, newest first (aria-sort="descending").
    Each row in the slot puts its Title cell in <th scope="row">. The first
    column (Number) is sticky, and table-scroll.js keeps a focused link clear
    of it. Below 40rem the hint "Scroll sideways to see more columns." shows
    under the region.
--}}
@props(['caption', 'captionId' => 'requests-caption', 'summaryId' => 'requests-summary', 'columns' => [], 'sortedBy' => null])
@php
    $hasSummary = isset($summary) && $summary->hasActualContent();
@endphp
<div {{ $attributes->class('table-block') }}>
    <p class="table-block__title" aria-hidden="true">{{ $caption }}</p>
    @if ($hasSummary)
        <p class="table-block__summary" id="{{ $summaryId }}">{{ $summary }}</p>
    @endif
    <div class="table-scroll" role="region" aria-labelledby="{{ $captionId }}" tabindex="0">
        <table class="table" @if ($hasSummary) aria-describedby="{{ $summaryId }}" @endif>
            <caption id="{{ $captionId }}" class="visually-hidden">{{ $caption }}</caption>
            <thead>
                <tr>
                    @foreach ($columns as $column)
                        <th scope="col" @if ($column === $sortedBy) aria-sort="descending" @endif>{{ $column }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                {{ $slot }}
            </tbody>
        </table>
    </div>
    <p class="table-scroll__hint">{{ __('requests.list.scroll_hint') }}</p>
    <script type="module" src="{{ asset('js/table-scroll.js') }}"></script>
</div>
