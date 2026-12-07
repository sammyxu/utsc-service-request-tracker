{{--
    The one message block at the top of <main>: the error summary when there
    are validation or rejection errors, otherwise a flashed success or
    information message, never both. Flash keys: session('success') and
    session('information'), each a sentence-case string. :anchors and :order
    pass through to <x-error-summary>. The app layout renders this by
    default; a page that needs anchors defines @section('messages') instead.
--}}
@props(['bag' => null, 'anchors' => [], 'order' => []])
@php
    $bag ??= $errors ?? null;
    $hasErrors = ($bag instanceof \Illuminate\Support\ViewErrorBag || $bag instanceof \Illuminate\Support\MessageBag) && $bag->any();
    $success = $hasErrors ? null : session('success');
    $information = $hasErrors ? null : session('information');
@endphp
@if ($hasErrors)
    <x-error-summary :errors="$bag" :anchors="$anchors" :order="$order" />
@elseif (is_string($success) && $success !== '')
    <x-flash type="success">{{ $success }}</x-flash>
@elseif (is_string($information) && $information !== '')
    <x-flash type="information">{{ $information }}</x-flash>
@endif
