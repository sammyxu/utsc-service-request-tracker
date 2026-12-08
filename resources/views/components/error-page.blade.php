{{--
    The body of every error page (S8): the code eyebrow, the Title Case H1,
    the sentence-case body in the slot, "Reference: :reference" in <code>
    and one link. :reference defaults to the correlation ID in the log
    Context; the line is left out when there is none. Pass the time as the
    "time" slot (an <x-time> element) to add " | :time". :link is
    role (Go to My Requests | Go to Request Queue | Go to Sign In, from
    :viewer['role']), home (Go to the Home Page) or none. Exception messages
    are never printed here.
--}}
@props(['code', 'heading', 'link' => 'role', 'viewer' => null, 'reference' => null])
@php
    $reference ??= \Illuminate\Support\Facades\Context::get('correlation_id');
    $reference = is_string($reference) && trim($reference) !== '' ? trim($reference) : null;
    $role = is_array($viewer) ? ($viewer['role'] ?? null) : null;
    $route = static fn (string $name): string => \Illuminate\Support\Facades\Route::has($name) ? route($name) : url('/');
    [$linkLabel, $linkHref] = match (true) {
        $link === 'home' => [__('app.error_pages.links.home'), url('/')],
        $link !== 'role' => [null, null],
        $role === 'requester' => [__('app.error_pages.links.requester'), $route('requests.index')],
        $role === 'agent' => [__('app.error_pages.links.agent'), $route('requests.index')],
        default => [__('app.error_pages.links.guest'), $route('login')],
    };
    $hasTime = isset($time) && $time->hasActualContent();
@endphp
<x-eyebrow>{{ __('app.error_pages.eyebrow', ['code' => (string) $code]) }}</x-eyebrow>
<h1>{{ $heading }}</h1>
<p>{{ $slot }}</p>
@if ($reference !== null)
    <p class="reference"><span>{{ __('app.error_pages.reference') }} <code>{{ $reference }}</code></span>@if ($hasTime)<x-meta.sep /><span>{{ $time }}</span>@endif</p>
@endif
@if ($linkLabel !== null)
    <p><a href="{{ $linkHref }}">{{ $linkLabel }}</a></p>
@endif
