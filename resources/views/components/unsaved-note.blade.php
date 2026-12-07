{{--
    A typed note whose form is no longer on the page (S4, S6, S7), shown as
    text below the status line so it can be copied. :note is plain text.
--}}
@props(['note'])
<div {{ $attributes->class('unsaved-note') }}>
    <p class="unsaved-note__label">Your note was not saved. Copy it if you still need it:</p>
    <p class="note-text">{{ $note }}</p>
</div>
