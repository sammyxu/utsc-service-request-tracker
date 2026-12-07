{{--
    Latest Note (S4, S6): the note of the history entry that set the current
    state, on the tinted panel, with the meta line ":name | :time". :note is
    plain text, escaped here and shown with its line breaks; pass the time as
    the "time" slot (an <x-time> element).
--}}
@props(['name', 'note'])
<div {{ $attributes->class(['panel', 'latest-note']) }}>
    <p class="panel__label">{{ __('requests.detail.latest_note') }}</p>
    <p class="panel__meta"><x-meta :items="[$name]">{{ $time ?? '' }}</x-meta></p>
    <p class="note-text">{{ $note }}</p>
</div>
