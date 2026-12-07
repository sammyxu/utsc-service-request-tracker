{{--
    A radio group in a <fieldset>: legend, group hint and group error belong
    to the fieldset ("{name}-hint", "{name}-error"). :options is a list of
    ['value' => 'hardware', 'label' => 'Hardware', 'hint' => '...'] (hint
    optional), or a map of value => label. Each radio's id is
    "{name}-{value}" with underscores as hyphens (category-hardware,
    category-account-access), so the error summary links to the first
    option. Nothing is preselected unless :value or old(:name) names an
    option. :form-id works as in <x-field.text>; pass required to mark every
    radio required. The group's error sits on the fieldset (its message and
    aria-describedby), never as aria-invalid on the radios, which ARIA does
    not allow on the radio role.
--}}
@props(['name', 'legend', 'options' => [], 'hint' => null, 'value' => null, 'error' => null, 'formId' => null])
@php
    $mine = $formId === null || old('form_id') === $formId;
    $message = $error ?? ($mine && isset($errors) ? $errors->first($name) : '');
    $message = is_string($message) ? $message : '';
    $current = $value ?? ($mine ? old($name) : null);
    $current = is_scalar($current) && ! is_bool($current) ? (string) $current : null;
    $choices = [];

    foreach ($options as $key => $option) {
        $choice = is_array($option)
            ? ['value' => (string) ($option['value'] ?? $key), 'label' => (string) ($option['label'] ?? ''), 'hint' => $option['hint'] ?? null]
            : ['value' => (string) $key, 'label' => (string) $option, 'hint' => null];
        $choice['id'] = $name.'-'.str_replace('_', '-', $choice['value']);
        $choices[] = $choice;
    }

    $describedBy = implode(' ', array_filter([
        filled($hint) ? $name.'-hint' : null,
        $message !== '' ? $name.'-error' : null,
    ]));
    $required = $attributes->has('required') && $attributes->get('required') !== false;
@endphp
<fieldset {{ $attributes->except('required')->class(['field', 'radios', 'field--error' => $message !== '']) }} @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif>
    <legend class="field__legend">{{ $legend }}</legend>
    @if (filled($hint))
        <x-field.hint :id="$name.'-hint'">{{ $hint }}</x-field.hint>
    @endif
    @if ($message !== '')
        <x-field.error :id="$name.'-error'" :message="$message" />
    @endif
    @foreach ($choices as $choice)
        <div class="radio">
            <input class="radio__input" type="radio" id="{{ $choice['id'] }}" name="{{ $name }}" value="{{ $choice['value'] }}" @checked($current === $choice['value']) @required($required) @if (filled($choice['hint'])) aria-describedby="{{ $choice['id'] }}-hint" @endif>
            <div class="radio__text">
                <label class="radio__label" for="{{ $choice['id'] }}">{{ $choice['label'] }}</label>
                @if (filled($choice['hint']))
                    <p class="radio__hint" id="{{ $choice['id'] }}-hint">{{ $choice['hint'] }}</p>
                @endif
            </div>
        </div>
    @endforeach
</fieldset>
