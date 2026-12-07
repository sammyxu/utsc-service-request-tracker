{{--
    A labelled text input: label, hint, error, then the input. The id
    defaults to the name; hint and error ids are "{id}-hint" and "{id}-error".
    The error comes from :error, else from $errors for :name; the value from
    :value, else old(:name) when it is a string. With :form-id, old input and
    errors show only when old('form_id') matches, so several forms on one page
    (each posting a hidden form_id) keep their own. Passwords are never
    refilled. Attributes such as required, autocomplete and spellcheck go on
    the input; there is never a maxlength (limits are hints).
--}}
@props(['name', 'label', 'id' => null, 'type' => 'text', 'hint' => null, 'value' => null, 'error' => null, 'formId' => null])
@php
    $id = filled($id) ? (string) $id : (string) $name;
    $mine = $formId === null || old('form_id') === $formId;
    $message = $error ?? ($mine && isset($errors) ? $errors->first($name) : '');
    $message = is_string($message) ? $message : '';
    $current = $value ?? ($mine && $type !== 'password' ? old($name) : null);
    $current = is_scalar($current) && ! is_bool($current) ? (string) $current : '';
    $describedBy = implode(' ', array_filter([
        filled($hint) ? $id.'-hint' : null,
        $message !== '' ? $id.'-error' : null,
    ]));
@endphp
<div @class(['field', 'field--error' => $message !== ''])>
    <label class="field__label" for="{{ $id }}">{{ $label }}</label>
    @if (filled($hint))
        <x-field.hint :id="$id.'-hint'">{{ $hint }}</x-field.hint>
    @endif
    @if ($message !== '')
        <x-field.error :id="$id.'-error'" :message="$message" />
    @endif
    <input {{ $attributes->class('input') }} type="{{ $type }}" id="{{ $id }}" name="{{ $name }}" @if ($type !== 'password') value="{{ $current }}" @endif @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif @if ($message !== '') aria-invalid="true" @endif>
</div>
