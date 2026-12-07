{{-- One Details pair: a Title Case :label and its value in the slot (a name, "Unassigned", a badge or a <time>). --}}
@props(['label'])
<div {{ $attributes->class('details__item') }}>
    <dt>{{ $label }}</dt>
    <dd>{{ $slot }}</dd>
</div>
