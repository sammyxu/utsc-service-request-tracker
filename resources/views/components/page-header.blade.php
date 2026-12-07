{{--
    The page's only H1, with an optional actions slot beside it (New Request
    on My Requests); below 40rem the actions move under the heading.
--}}
@props(['heading'])
<div {{ $attributes->class('page-header') }}>
    <h1>{{ $heading }}</h1>
    @isset($actions)
        <div class="page-header__actions">{{ $actions }}</div>
    @endisset
</div>
