{{--
    A labelled select. :options maps each value to its Title Case label, in
    order (['' => 'All States', 'new' => 'New', ...]); :selected is the value
    to mark, compared as a string. Selects never submit on change (WCAG
    3.2.2): the form's own button does.
--}}
@props(['name', 'label', 'options' => [], 'selected' => null, 'id' => null, 'hint' => null, 'error' => null])
@php
    $id = filled($id) ? (string) $id : (string) $name;
    $message = $error ?? (isset($errors) ? $errors->first($name) : '');
    $message = is_string($message) ? $message : '';
    $selected = is_scalar($selected) && ! is_bool($selected) ? (string) $selected : null;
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
    <select {{ $attributes->class('select') }} id="{{ $id }}" name="{{ $name }}" @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif @if ($message !== '') aria-invalid="true" @endif>
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
</div>
