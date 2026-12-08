{{--
    A labelled textarea, with the same label, hint, error, :form-id and
    old-input rules as <x-field.text>. The hint carries the length limit as
    text ("Up to 2,000 characters."); there is never a maxlength, which would
    silently cut pasted text. Typed text keeps its line breaks.
--}}
@props(['name', 'label', 'id' => null, 'hint' => null, 'value' => null, 'error' => null, 'formId' => null, 'rows' => 5])
@php
    $id = filled($id) ? (string) $id : (string) $name;
    $mine = $formId === null || old('form_id') === $formId;
    $message = $error ?? ($mine && isset($errors) ? $errors->first($name) : '');
    $message = is_string($message) ? $message : '';
    $current = $value ?? ($mine ? old($name) : null);
    $current = is_scalar($current) && ! is_bool($current) ? (string) $current : '';
    $hintId = \App\Support\ElementIds::hint($id);
    $errorId = \App\Support\ElementIds::error($id);
    $describedBy = implode(' ', array_filter([
        filled($hint) ? $hintId : null,
        $message !== '' ? $errorId : null,
    ]));
@endphp
<div @class(['field', 'field--error' => $message !== ''])>
    <label class="field__label" for="{{ $id }}">{{ $label }}</label>
    @if (filled($hint))
        <x-field.hint :id="$hintId">{{ $hint }}</x-field.hint>
    @endif
    @if ($message !== '')
        <x-field.error :id="$errorId" :message="$message" />
    @endif
    <textarea {{ $attributes->class('textarea') }} id="{{ $id }}" name="{{ $name }}" rows="{{ (int) $rows }}" @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif @if ($message !== '') aria-invalid="true" @endif>{{ $current }}</textarea>
</div>
