@props(['id'])
<p id="{{ $id }}" {{ $attributes->class('field__hint') }}>{{ $slot }}</p>{{-- A field hint, linked from its control with aria-describedby (ids such as title-hint). --}}