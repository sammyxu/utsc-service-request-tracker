<time {{ $attributes->merge(['datetime' => $datetime]) }}>{{ $text }}</time>{{--
    The view of App\View\Components\Time (<x-time :at="$date" />): the Toronto
    display text, with the UTC instant in datetime. Other attributes, such as
    class, pass through. No whitespace around the element, so it sits inline in
    <x-meta> and table cells.
--}}