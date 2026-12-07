{{--
    One History entry: the meta line ":name | :role | :time" (pass the time
    as the "time" slot), the change sentence in the slot ("Changed the state
    from New to In Progress."), and the note, if any, under the label "Note".
    :note is plain text, escaped here and shown with its line breaks. The
    rail and dot are decorative CSS.
--}}
@props(['actor', 'role', 'note' => null])
<li {{ $attributes->class('history__item') }}>
    <p class="history__meta"><x-meta :items="[$actor, $role]">{{ $time ?? '' }}</x-meta></p>
    <p class="history__sentence">{{ $slot }}</p>
    @if (is_string($note) && trim($note) !== '')
        <div class="history__note">
            <p class="history__note-label">{{ __('history.note') }}</p>
            <p class="note-text">{{ $note }}</p>
        </div>
    @endif
</li>
